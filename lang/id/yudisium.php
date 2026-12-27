<?php

return [
    'parent_label' => 'Data Yudisium',

    'actions' => [
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'close' => 'Tutup',
        'back_to_list' => 'Kembali ke Daftar',
        'detail' => 'Detail',
        'delete' => 'Hapus',
        'upload_file' => 'Unggah / Ubah Berkas',
        'delete_file' => 'Hapus Berkas',
        'open_file' => 'Lihat Berkas',
    ],

    'verification_statuses' => [
        'draft' => 'Draft',
        'pending_verification' => 'Menunggu Verifikasi',
        'needs_revision' => 'Perlu Revisi',
        'approved' => 'Disetujui',
    ],

    'period_statuses' => [
        'ongoing' => 'Sedang Berlangsung',
        'elapsed' => 'Telah Berlalu',
    ],

    'thesis_statuses' => [
        'completed' => 'SELESAI',
        'in_progress' => 'SEDANG DITEMPUH',
        'not_taken' => 'BELUM AMBIL',
    ],

    'eligibility_badges' => [
        'eligible' => 'ELIGIBLE',
        'ineligible' => 'TIDAK ELIGIBLE',
    ],

    'eligibility_reasons' => [
        'registered_participant' => 'Terdaftar sebagai Peserta Yudisium: :period',
        'unpaid_bills' => 'Masih Memiliki Tagihan Belum Lunas',
        'thesis_not_taken' => 'Belum Mengambil Tugas Akhir',
        'thesis_in_progress' => 'Tugas Akhir Belum Selesai',
        'min_ipk' => 'IPK Minimal Lulus :ipk',
        'min_credits' => 'SKS Lulus Minimal :credits SKS',
        'remaining_mandatory' => 'Masih Memiliki :count Sisa MK Wajib',
        'all_met' => 'Memenuhi Seluruh Syarat Yudisium',
    ],

    'study_duration_format' => ':years Tahun :months Bulan (:semesters semester)',

    'eligibility' => [
        'nav_label' => 'Eligible / Pengajuan Yudisium',
        'label' => 'Eligible Yudisium',
        'plural_label' => 'Eligible Yudisium',
        'title' => 'Eligible Yudisium',
        'subheading' => 'Daftar Mahasiswa Eligible Yudisium',
        'search_placeholder' => 'Cari Eligible Yudisium',
        'empty_table' => 'Tidak ada data mahasiswa ditemukan.',

        'filters' => [
            'academic_period' => 'Periode Akademik',
            'unit' => 'Unit Kerja',
            'entry_period' => 'Angkatan',
            'all_entry_periods' => '-- Semua Angkatan --',
            'eligibility_status' => 'Status Eligible',
            'all_eligibility_statuses' => '-- Semua Status --',
            'eligible' => 'Eligible',
            'ineligible' => 'Tidak Eligible',
            'participant_status' => 'Status Peserta Yudisium',
            'all_participant_statuses' => '-- Semua Status Peserta Yudisium --',
            'registered' => 'Sudah Terdaftar',
            'unregistered' => 'Belum Terdaftar',
        ],

        'columns' => [
            'student' => 'Mahasiswa',
            'study_program' => 'Program Studi',
            'study_duration' => 'Masa Studi',
            'passed_credits' => 'SKS Lulus',
            'passed_ipk' => 'IPK Lulus',
            'thesis' => 'Tugas Akhir',
            'remaining_mandatory' => 'Sisa MK Wajib',
            'bill_free' => 'Bebas Tagihan',
            'status' => 'Status',
            'notes' => 'Keterangan',
            'actions' => 'Aksi',
        ],

        'actions' => [
            'show_recap' => 'Tampilkan Rekapitulasi',
            'print' => 'Cetak',
            'bulk_add' => 'Tambah Pengajuan Yudisium Massal',
            'add_single' => 'Tambah ke Yudisium',
        ],

        'recap_modal' => [
            'heading' => 'Rekapitulasi Mahasiswa Eligible Yudisium',
            'columns' => [
                'study_program' => 'Program Studi',
                'entry_period' => 'Angkatan',
                'eligible_count' => 'Jumlah Eligible',
            ],
            'total_label' => 'Total Mahasiswa Eligible',
            'empty' => 'Tidak ada mahasiswa eligible yudisium pada filter yang dipilih.',
        ],

        'bulk_add_modal' => [
            'heading' => 'Tambah Pengajuan Yudisium',
            'period_field' => 'Periode Yudisium',
            'period_placeholder' => 'Pilih Periode Yudisium',
            'info_callout' => 'Periode Yudisium yang muncul berdasarkan periode akademik dan program studi yang dipilih pada filter halaman ini.',
        ],

        'single_add_modal' => [
            'heading' => 'Tambah Mahasiswa ke Yudisium',
            'description' => 'Daftarkan mahasiswa yang telah memenuhi syarat kelulusan ke periode yudisium yang tersedia.',
            'ineligible_warning' => 'Mahasiswa tidak eligible: Tidak memenuhi syarat kelulusan.',
            'student_info_section' => 'Informasi Mahasiswa',
            'fields' => [
                'nim' => 'NIM',
                'name' => 'Nama',
                'study_program' => 'Program Studi',
                'entry_period' => 'Angkatan',
                'yudisium_period' => 'Pilih Periode Yudisium',
            ],
            'period_table' => [
                'name' => 'Nama Periode',
                'status' => 'Status Periode',
                'start_date' => 'Tgl. Awal Periode',
                'end_date' => 'Tgl. Akhir Periode',
                'eligibility' => 'Status Eligible',
            ],
            'no_periods' => 'Belum ada periode yudisium yang tersedia.',
        ],

        'notifications' => [
            'single_saved' => 'Mahasiswa berhasil didaftarkan ke pengajuan yudisium.',
            'bulk_saved' => ':created pengajuan yudisium berhasil ditambahkan (:skipped dilewati karena sudah terdaftar).',
            'no_valid_students' => 'Tidak ada mahasiswa terpilih untuk diproses.',
        ],

        'report' => [
            'title' => 'MAHASISWA ELIGIBLE YUDISIUM',
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Nama Mahasiswa',
                'study_program' => 'Program Studi',
                'study_duration' => 'Masa Studi',
                'passed_credits' => 'SKS Lulus',
                'passed_ipk' => 'IPK Lulus',
                'thesis' => 'Tugas Akhir',
                'remaining_mandatory' => 'Sisa MK Wajib',
                'bill_free' => 'Bebas Tagihan',
                'status' => 'Status',
                'notes' => 'Keterangan',
            ],
            'bill_free_yes' => 'Bebas',
            'bill_free_no' => 'Belum Lunas',
            'empty' => 'Tidak ada data mahasiswa untuk kriteria filter ini.',
        ],
    ],

    'validation' => [
        'nav_label' => 'Validasi Pengajuan Yudisium',
        'label' => 'Validasi Pengajuan Yudisium',
        'plural_label' => 'Validasi Pengajuan Yudisium',
        'title' => 'Validasi Pengajuan Yudisium',
        'subheading' => 'Mahasiswa yang mendaftar pengajuan yudisium',
        'search_placeholder' => 'Cari Validasi Pengajuan Yudisium',
        'empty_table' => 'Belum ada data pengajuan yudisium.',

        'filters' => [
            'academic_period' => 'Periode Akademik',
            'all_periods' => '-- Semua Periode --',
            'unit' => 'Unit',
            'yudisium_period' => 'Periode Yudisium',
            'all_yudisium_periods' => '-- Semua Periode --',
            'participant' => 'Peserta Yudisium',
            'all_participants' => '-- Semua Status Peserta Yudisium --',
            'is_participant_yes' => 'Sudah Peserta Yudisium',
            'is_participant_no' => 'Belum Peserta Yudisium',
            'status' => 'Status',
            'all_statuses' => '-- Semua Status --',
        ],

        'columns' => [
            'student' => 'Mahasiswa',
            'program_and_entry' => 'Program Studi & Angkatan',
            'yudisium_period' => 'Periode Yudisium',
            'verification_status' => 'Status Verifikasi',
            'is_participant' => 'Peserta Yudisium ?',
            'actions' => 'Aksi',
        ],

        'actions' => [
            'add_application' => 'Tambah Pengajuan Yudisium',
            'approve' => 'Setujui',
            'cancel_approval' => 'Batalkan Setujui',
        ],

        'modals' => [
            'approve' => [
                'heading' => 'Konfirmasi Validasi Yudisium',
                'description' => 'Apakah Anda yakin ingin memvalidasi pengajuan yudisium dari mahasiswa berikut?',
                'submit' => 'Setujui',
            ],
            'cancel_approval' => [
                'heading' => 'Konfirmasi Pembatalan Validasi',
                'description' => 'Apakah Anda yakin ingin membatalkan validasi pengajuan yudisium dari mahasiswa berikut?',
                'submit' => 'Batalkan Setujui',
            ],
            'delete' => [
                'heading' => 'Hapus Pengajuan Yudisium',
                'description' => 'Apakah Anda yakin ingin menghapus pengajuan yudisium ini beserta seluruh berkas persyaratannya?',
            ],
        ],

        'notifications' => [
            'approved' => ':count pengajuan yudisium berhasil disetujui dan ditetapkan sebagai peserta yudisium.',
            'approval_cancelled' => 'Validasi :count pengajuan yudisium berhasil dibatalkan.',
            'deleted' => 'Pengajuan yudisium berhasil dihapus.',
        ],
    ],

    'detail' => [
        'title' => 'Detail Berkas Pengajuan Yudisium',
        'breadcrumb' => 'Detail Berkas',
        'participant_warning' => 'Mahasiswa sudah menjadi peserta yudisium. Pengubahan periode yudisium hanya dapat dilakukan di Daftar Yudisium.',

        'sections' => [
            'yudisium_data' => 'Data Yudisium',
            'requirements' => 'Berkas Persyaratan Yudisium',
            'requirements_subtitle' => 'Silakan lengkapi berkas dan persyaratan untuk dapat mendaftar yudisium.',
            'identity_documents' => 'Upload KTP dan Pas Foto',
        ],

        'summary_fields' => [
            'student_name' => 'Nama Mahasiswa',
            'nim' => 'NIM',
            'nik' => 'NIK',
            'gender' => 'Jenis Kelamin',
            'birth_place_date' => 'Tempat & Tanggal Lahir',
            'student_status' => 'Status Mahasiswa',
            'entry_period' => 'Angkatan',
            'study_program' => 'Program Studi',
            'yudisium_period' => 'Periode Yudisium',
            'registered_at' => 'Tanggal Pendaftaran',
            'eligibility_status' => 'Status Eligible',
            'application_status' => 'Status Pengajuan',
            'is_participant' => 'Peserta Yudisium',
            'approved_at' => 'Tanggal Disetujui',
        ],

        'yes' => 'Ya',
        'no' => 'Tidak',
        'not_uploaded' => 'Belum ada berkas diunggah',
        'last_updated' => 'Terakhir Diubah: :time',
        'never_updated' => 'Terakhir Diubah: -',

        'requirements_table' => [
            'no' => 'No.',
            'name' => 'Nama Syarat',
            'upload' => 'Upload Berkas',
            'verification_status' => 'Status Verifikasi',
            'revision_notes' => 'Keterangan Revisi',
            'revision_placeholder' => 'Tulis catatan revisi bila diperlukan...',
            'empty' => 'Belum ada daftar syarat berkas yudisium yang aktif.',
        ],

        'identity' => [
            'ktp_title' => 'Upload KTP',
            'ktp_subtitle' => 'Foto/Scan KTP',
            'photo_title' => 'Upload Pas Foto',
            'photo_subtitle' => 'Upload Pas Foto',
            'verification_status' => 'Status Verifikasi',
            'empty_ktp' => 'Belum ada foto/scan KTP diunggah',
            'empty_photo' => 'Belum ada pas foto diunggah',
        ],

        'upload_modals' => [
            'document_heading' => 'Unggah Berkas: :name',
            'document_field' => 'Berkas Persyaratan',
            'document_helper' => 'Format yang didukung: PDF, JPG, JPEG, PNG. Ukuran maksimal 5 MB.',
            'ktp_heading' => 'Unggah Foto / Scan KTP',
            'ktp_field' => 'Berkas KTP',
            'photo_heading' => 'Unggah Pas Foto',
            'photo_field' => 'Berkas Pas Foto',
            'image_helper' => 'Format gambar (JPG, JPEG, PNG). Ukuran maksimal 2 MB.',
            'delete_document_heading' => 'Hapus Berkas Persyaratan',
            'delete_document_description' => 'Apakah Anda yakin ingin menghapus berkas yang telah diunggah untuk syarat ini?',
            'delete_identity_heading' => 'Hapus Berkas Identitas',
            'delete_identity_description' => 'Apakah Anda yakin ingin menghapus berkas yang telah diunggah ini?',
        ],

        'notifications' => [
            'verification_saved' => 'Status verifikasi berkas pengajuan yudisium berhasil disimpan.',
            'document_uploaded' => 'Berkas persyaratan berhasil diperbarui.',
            'document_deleted' => 'Berkas persyaratan berhasil dihapus.',
            'identity_uploaded' => 'Berkas identitas berhasil diperbarui.',
            'identity_deleted' => 'Berkas identitas berhasil dihapus.',
        ],
    ],
];
