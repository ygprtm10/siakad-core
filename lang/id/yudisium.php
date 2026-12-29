<?php

return [
    'parent_label' => 'Data Yudisium',

    'actions' => [
        'add' => 'Tambah',
        'edit' => 'Edit',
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

    'decree' => [
        'nav_label' => 'Penetapan Yudisium',
        'label' => 'Penetapan SK Yudisium',
        'plural_label' => 'Penetapan SK Yudisium',
        'list_title' => 'Penetapan SK Yudisium',
        'create_title' => 'Tambah SK Yudisium',
        'edit_title' => 'Ubah SK Yudisium',
        'view_title' => 'Detail SK Yudisium',
        'search_placeholder' => 'Cari Penetapan SK Yudisium',
        'empty_table' => 'Data kosong',

        'statuses' => [
            'draft' => 'Draft',
            'finalized' => 'Ditetapkan',
        ],

        'filters' => [
            'academic_period' => 'Periode Akademik',
            'all_academic_periods' => '-- Semua Periode Akademik --',
            'yudisium_period' => 'Periode Yudisium',
            'all_yudisium_periods' => '-- Semua Periode Yudisium --',
            'choose_all' => '-- Pilih Semua --',
            'unit' => 'Unit',
            'status' => 'Status',
            'all_statuses' => '-- Semua Status --',
        ],

        'columns' => [
            'decree_number' => 'Nomor SK Yudisium',
            'yudisium_period' => 'Periode Yudisium',
            'decree_date' => 'Tgl. SK Yudisium',
            'ceremony_date' => 'Tgl. Prosesi Yudisium',
            'status' => 'Status',
            'participants_count' => 'Peserta Yudisium',
            'actions' => 'Aksi',
        ],

        'form' => [
            'filter_section' => 'Filter Peserta Yudisium',
            'decree_section' => 'Data SK Yudisium',
            'ceremony_date' => 'Tgl. Keluar',
            'decree_number' => 'Nomor SK Yudisium',
            'decree_date' => 'Tgl. SK Yudisium',
            'participants_section' => 'Peserta Yudisium (:count)',
            'participants_notice' => 'Daftar ini hanya menampilkan peserta yudisium yang masih Belum memiliki SK',
            'search_participants_placeholder' => 'Cari NIM atau nama mahasiswa...',
            'no_participants' => 'Tidak ada peserta yudisium yang belum memiliki SK sesuai filter.',
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Nama Mahasiswa',
                'study_program' => 'Program Studi',
                'entry_period' => 'Angkatan',
                'yudisium_period' => 'Periode Yudisium',
            ],
            'pagination' => [
                'showing' => 'Menampilkan :from - :to dari :total data',
                'previous' => 'Sebelumnya',
                'next' => 'Berikutnya',
                'page_of' => 'Halaman :page dari :last',
            ],
        ],

        'detail' => [
            'summary_section' => 'Informasi SK Yudisium',
            'participants_section' => 'Peserta Yudisium (:count)',
            'fields' => [
                'decree_number' => 'Nomor SK Yudisium',
                'decree_date' => 'Tgl. SK Yudisium',
                'ceremony_date' => 'Tgl. Keluar / Prosesi Yudisium',
                'academic_period' => 'Periode Akademik',
                'yudisium_period' => 'Periode Yudisium',
                'status' => 'Status Penetapan',
                'participants_count' => 'Jumlah Peserta',
                'finalized_at' => 'Tanggal Ditetapkan',
                'finalized_by' => 'Ditetapkan Oleh',
            ],
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Nama Mahasiswa',
                'study_program' => 'Program Studi',
                'entry_period' => 'Angkatan',
                'yudisium_period' => 'Periode Yudisium',
                'student_status' => 'Status Mahasiswa',
                'sk_number' => 'No. SK',
                'sk_date' => 'Tgl. SK',
            ],
            'empty_participants' => 'Belum ada peserta yudisium yang terhubung pada SK ini.',
        ],

        'actions' => [
            'finalize' => 'Tetapkan SK',
            'revert_finalization' => 'Batalkan Penetapan',
        ],

        'modals' => [
            'finalize' => [
                'heading' => 'Konfirmasi Penetapan SK Yudisium',
                'description' => 'Apakah Anda yakin ingin menetapkan SK Yudisium ini? Seluruh mahasiswa peserta pada SK ini akan diubah statusnya menjadi Lulus.',
                'submit' => 'Tetapkan SK',
            ],
            'revert' => [
                'heading' => 'Konfirmasi Pembatalan Penetapan SK',
                'description' => 'Apakah Anda yakin ingin membatalkan penetapan SK Yudisium ini? Status SK akan kembali menjadi Draft dan status mahasiswa lulus akan dikembalikan ke Aktif.',
                'submit' => 'Batalkan Penetapan',
            ],
            'delete' => [
                'heading' => 'Hapus SK Yudisium',
                'description' => 'Apakah Anda yakin ingin menghapus SK Yudisium ini? Seluruh peserta akan dilepas dari SK ini dan kembali berstatus belum memiliki SK.',
            ],
        ],

        'validation' => [
            'participants_required' => 'Pilih minimal 1 peserta yudisium untuk ditetapkan pada SK.',
            'decree_number_unique' => 'Nomor SK Yudisium sudah digunakan.',
        ],

        'notifications' => [
            'created' => 'SK Yudisium berhasil disimpan.',
            'updated' => 'SK Yudisium berhasil diperbarui.',
            'finalized' => 'SK Yudisium berhasil ditetapkan dan status peserta telah diubah menjadi Lulus.',
            'reverted' => 'Penetapan SK Yudisium berhasil dibatalkan.',
            'deleted' => 'SK Yudisium berhasil dihapus.',
        ],
    ],

    'numbering' => [
        'nav_label' => 'Penomoran Dokumen',
        'title' => 'Penomoran Dokumen',
        'subheading' => 'Penomoran Dokumen Yudisium (SK/Ijasah/Transkrip)',
        'search_placeholder' => 'Cari Penomoran Dokumen',
        'empty_table' => 'Data kosong',

        'filters' => [
            'yudisium_period' => 'Periode Yudisium',
            'all_yudisium_periods' => '-- Semua Periode Yudisium --',
            'study_program' => 'Program Studi',
        ],

        'columns' => [
            'nim' => 'NIM',
            'student_name' => 'Nama Mahasiswa',
            'sk_number' => 'No. SK',
            'sk_date' => 'Tgl. SK',
            'diploma_number' => 'No. Ijasah',
            'diploma_date' => 'Tgl. Ijasah',
            'transcript_number' => 'No. Transkrip',
            'transcript_date' => 'Tgl. Transkrip',
            'pisn_number' => 'No. Ijasah Nasional (PISN)',
            'diploma_collected_at' => 'Tgl. Pengambilan Ijazah',
            'skpi_number' => 'No. SKPI',
            'skpi_date' => 'Tgl. SKPI',
        ],

        'actions' => [
            'sk' => 'Penomoran SK',
            'diploma' => 'Penomoran Ijazah',
            'transcript' => 'Penomoran Transkrip',
            'skpi' => 'Penomoran SKPI',
        ],

        'modals' => [
            'sk_heading' => 'Penomoran SK Yudisium',
            'diploma_heading' => 'Penomoran Ijazah',
            'transcript_heading' => 'Penomoran Transkrip',
            'skpi_heading' => 'Penomoran SKPI',
            'doc_labels' => [
                'sk' => 'SK Yudisium',
                'diploma' => 'Ijazah',
                'transcript' => 'Transkrip',
                'skpi' => 'SKPI',
            ],
            'callout_line_1' => 'Tanda * pada Nomor akan diganti oleh angka urut dimulai dari Mulai berdasarkan NIM peserta yudisium',
            'callout_line_2' => 'Penting : Semua Nomor :label pada data dibawah akan digenerate Ulang',
            'fields' => [
                'pattern' => 'Nomor',
                'pattern_placeholder' => '15.***',
                'start_number' => 'Mulai',
                'document_date' => 'Tanggal',
            ],
            'submit' => 'Set Nomor dan Tanggal',
        ],

        'notifications' => [
            'generated' => 'Berhasil menomori :count peserta yudisium untuk :label.',
            'no_participants' => 'Tidak ada peserta yudisium yang sesuai filter aktif untuk diberi nomor.',
        ],
    ],

    'participants' => [
        'nav_label' => 'Daftar Yudisium / Tambah Peserta',
        'label' => 'Peserta Yudisium',
        'plural_label' => 'Daftar Yudisium',
        'list_title' => 'Daftar Yudisium',
        'list_subheading' => 'Daftar Mahasiswa Terdaftar Yudisium',
        'create_title' => 'Data Yudisium',
        'create_subheading' => 'Detail Mahasiswa Peserta Yudisium',
        'search_placeholder' => 'Cari Daftar Yudisium',
        'empty_table' => 'Belum ada peserta yudisium terdaftar.',

        'filters' => [
            'yudisium_period' => 'Periode Yudisium',
            'study_program' => 'Program Studi',
            'entry_year' => 'Angkatan',
            'student_status' => 'Status Mahasiswa',
            'choose_all' => '-- Pilih Semua --',
        ],

        'columns' => [
            'yudisium_period' => 'Periode Yudisium',
            'student_name' => 'Nama Mahasiswa',
            'program_and_entry' => 'Prodi dan Periode Masuk',
            'student_status' => 'Status Mahasiswa',
            'sk_number' => 'No. SK Yudisium',
            'diploma_and_pisn' => 'No. Ijazah / PISN',
            'semester' => 'Smt',
            'credits' => 'SKS',
            'ipk' => 'IPK',
            'predicate' => 'Predikat Kelulusan',
            'actions' => 'Aksi',
        ],

        'actions' => [
            'action_group' => 'Aksi',
            'print_group' => 'Cetak',
            'check_pisn_status' => 'Periksa Status Upload PISN',
            'add_new' => 'Tambah Baru',
            'change_history' => 'Histori Perubahan',
            'import_pisn' => 'Import PISN',
            'import_yudisium' => 'Import Yudisium',
            'download_photos' => 'Download Foto Mahasiswa Lulus',
            'print_yudisium_list' => 'Daftar Yudisium',
            'print_transcript' => 'Transkrip Mahasiswa',
            'print_diploma' => 'Ijazah Mahasiswa',
            'download_template' => 'Download',
            'import_submit' => 'Import',
            'download_submit' => 'Download',
        ],

        'form' => [
            'info_callout_title' => 'Ketentuan Kelulusan Mahasiswa',
            'info_callout_intro' => 'Pengisian ketiga kolom di bawah ini akan otomatis mengubah Status Mahasiswa menjadi Lulus:',
            'info_callout_bullets' => [
                'No. SK Yudisium',
                'Tgl. SK Yudisium',
                'Tgl. Keluar',
            ],
            'warning_callout_title' => 'Perhatian Pengisian PISN',
            'warning_callout_body' => 'Jika belum memiliki Nomor Ijazah Nasional (PISN/Sertifikat Profesi), biarkan kolom kosong (jangan diisi tanda strip atau spasi) agar pembacaan sistem PISN tetap valid.',
            'section_title' => 'Data Peserta & Dokumen Yudisium',
            'fields' => [
                'student_id' => 'Mahasiswa',
                'student_placeholder' => 'Cari NIM atau Nama Mahasiswa...',
                'yudisium_period_id' => 'Periode Yudisium',
                'yudisium_period_placeholder' => '-- Pilih Periode Yudisium --',
                'graduation_date' => 'Tgl. Keluar',
                'sk_date' => 'Tgl. SK Yudisium',
                'sk_number' => 'No. SK Yudisium',
                'diploma_date' => 'Tgl. Ijazah',
                'diploma_number' => 'No. Ijazah dari Perguruan Tinggi',
                'transcript_date' => 'Tgl. Transkrip',
                'transcript_number' => 'No. Transkrip',
                'skpi_number' => 'No. SKPI',
                'skpi_date' => 'Tgl. SKPI',
                'pisn_number' => 'No. Ijazah Nasional (PISN/Sertifikat Profesi)',
                'is_diploma_collected' => 'Ijazah Sudah Diambil?',
                'diploma_collected_at' => 'Tgl. Pengambilan Ijazah',
                'semester' => 'Semester',
                'passed_credits' => 'SKS Lulus',
                'passed_ipk' => 'IPK Lulus',
            ],
        ],

        'pisn_status' => [
            'modal_heading' => 'Daftar Proses Impor PISN',
            'empty' => 'Tidak ada proses import PISN yang sedang berjalan',
            'columns' => [
                'started_at' => 'Waktu Request Mulai',
                'total' => 'Total',
                'success' => 'Berhasil',
                'failed' => 'Gagal',
                'notes' => 'Keterangan',
                'duration' => 'Durasi Waktu',
                'actions' => 'Aksi',
            ],
            'statuses' => [
                'running' => 'Berjalan',
                'completed' => 'Selesai',
                'failed' => 'Gagal',
            ],
            'row_skipped' => 'Baris :row dilewati karena NIM atau PISN kosong.',
            'row_not_found' => 'Baris :row: Peserta dengan NIM ":nim" tidak ditemukan.',
        ],

        'history' => [
            'title' => 'Histori Yudisium',
            'subheading' => 'Data Histori Yudisium',
            'back_to_participant' => 'Kembali ke Data Yudisium',
            'student_summary' => 'Informasi Mahasiswa',
            'show_all' => 'Tampilkan Semua',
            'empty_table' => 'Belum ada histori perubahan data yudisium.',
            'strip' => [
                'nim' => 'NIM',
                'student_name' => 'Nama Mahasiswa',
                'study_program' => 'Program Studi',
                'credits_and_ipk' => 'SKS Lulus / IPK Lulus',
                'curriculum_year' => 'Tahun Kurikulum',
                'semester' => 'Semester',
                'student_status' => 'Status Mahasiswa',
                'entry_period' => 'Angkatan',
            ],
            'columns' => [
                'occurred_at' => 'Waktu',
                'action' => 'Aksi',
                'user' => 'User',
                'old_values' => 'Data Awal',
                'new_values' => 'Data Baru',
            ],
        ],

        'modals' => [
            'import_pisn' => [
                'heading' => 'Import PISN',
                'file_label' => 'File Upload',
                'file_helper' => 'xlsx, xls (maxsize: 5 MB)',
                'yudisium_period' => 'Periode Yudisium',
                'study_program' => 'Program Studi',
                'info_title' => 'Petunjuk Import PISN',
                'info_body' => 'Gunakan tombol Download untuk mengunduh template Excel (Format Isian). Proses import hanya memperbarui kolom No. Ijazah Nasional (PISN/Sertifikat Profesi) berdasarkan NIM peserta yudisium yang sudah terdaftar.',
            ],
            'import_yudisium' => [
                'heading' => 'Import Yudisium',
                'file_label' => 'File Upload',
                'file_helper' => 'xlsx, xls (maxsize: 5 MB)',
                'info_title' => 'Petunjuk Import Yudisium',
                'info_body' => 'Gunakan tombol Download untuk mengunduh template Excel 2 sheet (Format Isian dan Daftar Periode Yudisium). Mengisi Tgl. Keluar, Tgl. SK Yudisium, dan No. SK Yudisium sekaligus akan otomatis mengubah status mahasiswa menjadi Lulus.',
            ],
            'download_photos' => [
                'heading' => 'Download Foto Mahasiswa Lulus',
                'yudisium_period' => 'Periode Yudisium',
                'unit_key' => 'Unit Kerja',
            ],
            'delete' => [
                'heading' => 'Hapus Peserta Yudisium',
                'description' => 'Apakah Anda yakin ingin menghapus data peserta yudisium ini?',
            ],
            'bulk_delete' => [
                'heading' => 'Hapus Peserta Yudisium Terpilih',
                'description' => 'Apakah Anda yakin ingin menghapus seluruh peserta yudisium yang dipilih?',
            ],
        ],

        'import_errors' => [
            'file_missing' => 'Berkas Excel tidak ditemukan atau gagal dibaca.',
            'empty_file' => 'Berkas Excel tidak memiliki baris data untuk diimpor.',
            'row_missing_required' => 'Baris :row: NIM dan Periode Yudisium wajib diisi.',
            'row_student_not_found' => 'Baris :row: Mahasiswa dengan NIM ":nim" tidak ditemukan.',
            'row_period_not_found' => 'Baris :row: Periode Yudisium ":period" tidak ditemukan.',
        ],

        'notifications' => [
            'created' => 'Peserta yudisium berhasil ditambahkan.',
            'created_graduated' => 'Peserta yudisium berhasil ditambahkan dan status mahasiswa otomatis diubah menjadi Lulus.',
            'updated' => 'Data peserta yudisium berhasil diperbarui.',
            'updated_graduated' => 'Data peserta yudisium berhasil diperbarui dan status mahasiswa otomatis diubah menjadi Lulus.',
            'deleted' => 'Peserta yudisium berhasil dihapus.',
            'import_pisn_result' => 'Import PISN selesai: :updated diperbarui, :skipped dilewati, :not_found tidak ditemukan.',
            'import_yudisium_result' => 'Import Yudisium selesai: :imported berhasil diimpor, :skipped dilewati.',
            'no_photos' => 'Tidak ditemukan file foto mahasiswa lulus yang tersedia untuk periode dan unit kerja yang dipilih.',
        ],
    ],

    'requirements' => [
        'nav_label' => 'Syarat Yudisium',
        'label' => 'Syarat Yudisium',
        'plural_label' => 'Syarat Yudisium',
        'title' => 'Syarat Yudisium',
        'search_placeholder' => 'Cari Syarat Yudisium',
        'empty_table' => 'Belum ada data syarat yudisium.',

        'columns' => [
            'no' => 'No.',
            'name' => 'Nama Syarat',
            'description' => 'Keterangan',
            'is_active' => 'Aktif?',
            'actions' => 'Aksi',
        ],

        'fields' => [
            'name' => 'Nama Syarat',
            'description' => 'Keterangan',
            'is_active_toggle' => 'Aktif?',
        ],

        'modals' => [
            'create_heading' => 'Tambah Syarat Yudisium',
            'edit_heading' => 'Edit Syarat Yudisium',
            'delete_heading' => 'Hapus Syarat Yudisium',
            'delete_description' => 'Apakah Anda yakin ingin menghapus syarat yudisium ini?',
        ],

        'notifications' => [
            'created' => 'Syarat yudisium berhasil ditambahkan.',
            'updated' => 'Syarat yudisium berhasil diperbarui.',
            'deleted' => 'Syarat yudisium berhasil dihapus.',
            'in_use' => 'Syarat yudisium ini masih digunakan pada pengaturan Syarat Yudisium Per Prodi dan tidak dapat dihapus.',
        ],
    ],

    'period_requirements' => [
        'nav_label' => 'Syarat Yudisium Per Prodi',
        'label' => 'Syarat Yudisium Per Prodi',
        'plural_label' => 'Syarat Yudisium Per Prodi',
        'title' => 'Syarat Yudisium Per Prodi',
        'detail_title' => 'Data Pengaturan Periode Yudisium Per Prodi',
        'search_placeholder' => 'Cari Syarat Yudisium Per Prodi',
        'empty_table' => 'Belum ada data pengaturan syarat yudisium per prodi.',
        'empty_items' => 'Belum ada syarat yudisium yang ditambahkan pada pengaturan ini.',
        'inheritance_note' => 'Pengaturan akan diterapkan pada semua unit dibawah :unit.',

        'callout' => [
            'bullet_1' => 'Pengaturan pada tingkat Universitas atau Fakultas akan diterapkan secara otomatis pada seluruh program studi di bawahnya kecuali memiliki pengaturan khusus.',
            'bullet_2_prefix' => 'Jika pilihan syarat tidak tampil, maka pastikan syarat telah aktif',
            'bullet_2_link' => 'disini',
        ],

        'filters' => [
            'academic_period' => 'Periode Akademik',
            'unit' => 'Unit',
        ],

        'fields' => [
            'academic_period' => 'Periode Akademik',
            'unit' => 'Unit',
        ],

        'placeholders' => [
            'select_period' => '-- Pilih Periode Akademik --',
            'select_unit' => '-- Pilih Unit --',
            'select_requirement' => '-- Pilih Syarat Yudisium --',
        ],

        'sections' => [
            'items_heading' => 'Daftar Syarat Yudisium',
        ],

        'columns' => [
            'study_program' => 'Program Studi',
            'requirements' => 'Syarat Yudisium',
            'requirement_name' => 'Nama Syarat',
            'description' => 'Keterangan',
            'upload' => 'Upload',
            'upload_question' => 'Upload?',
            'is_required' => 'Syarat Wajib?',
            'actions' => 'Aksi',
        ],

        'actions' => [
            'add_setting' => 'Tambah Pengaturan Syarat',
            'add_requirement' => '+ Tambah Syarat',
            'see_all' => 'Lihat Semua',
            'edit_requirements' => 'Ubah Syarat',
        ],

        'modals' => [
            'detail_heading' => 'Detail Syarat Yudisium :unit',
            'group_subheader' => 'Syarat :unit',
            'delete_heading' => 'Hapus Pengaturan Syarat Yudisium',
            'delete_description' => 'Apakah Anda yakin ingin menghapus pengaturan syarat yudisium untuk unit ini?',
        ],

        'validation' => [
            'header_required' => 'Periode Akademik dan Unit wajib dipilih.',
            'duplicate_requirement' => 'Setiap syarat yudisium hanya dapat dipilih satu kali dalam satu pengaturan.',
            'period_unit_unique' => 'Pengaturan syarat untuk Periode Akademik dan Unit tersebut sudah ada.',
        ],

        'notifications' => [
            'created' => 'Pengaturan syarat yudisium per prodi berhasil disimpan.',
            'updated' => 'Pengaturan syarat yudisium per prodi berhasil diperbarui.',
            'deleted' => 'Pengaturan syarat yudisium per prodi berhasil dihapus.',
        ],
    ],

    'reports' => [
        'yudisium_list' => [
            'nav_label' => 'Daftar Yudisium',
            'title' => 'Yudisium',
            'report_title' => 'DAFTAR PESERTA YUDISIUM',
            'fields' => [
                'yudisium_period' => 'Periode Yudisium',
                'diploma_collection_status' => 'Status Pengambilan Ijazah',
                'unit' => 'Unit Kerja',
                'entry_year' => 'Angkatan',
            ],
            'placeholders' => [
                'all_periods' => '-- Semua Periode Yudisium --',
                'select_entry_year' => '-- Pilih Angkatan --',
            ],
            'collection_statuses' => [
                'all' => 'Semua',
                'collected' => 'Sudah Diambil',
                'uncollected' => 'Belum Diambil',
            ],
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Nama Mahasiswa',
                'study_program' => 'Program Studi',
                'entry_year' => 'Angkatan',
                'yudisium_period' => 'Periode Yudisium',
                'sk_number' => 'No. SK Yudisium',
                'sk_date' => 'Tgl. SK',
                'graduation_date' => 'Tgl. Keluar',
                'diploma_number' => 'No. Ijazah',
                'pisn_number' => 'No. Ijazah Nasional (PISN)',
                'diploma_status' => 'Pengambilan Ijazah',
                'ipk' => 'IPK',
                'predicate' => 'Predikat Kelulusan',
            ],
            'empty' => 'Tidak ada data peserta yudisium sesuai filter yang dipilih.',
        ],

        'student_transcript' => [
            'nav_label' => 'Transkrip Mahasiswa',
            'title' => 'Transkrip',
            'report_title' => 'TRANSKRIP AKADEMIK',
            'fields' => [
                'student' => 'Mahasiswa',
                'unit' => 'Unit Kerja',
                'yudisium_period' => 'Periode Yudisium',
                'entry_year' => 'Angkatan',
            ],
            'placeholders' => [
                'search_student' => 'Cari NIM atau Nama Mahasiswa...',
                'select_period' => '-- Pilih Periode Yudisium --',
                'select_entry_year' => '-- Pilih Angkatan --',
            ],
            'helpers' => [
                'student_optional' => 'Isi jika hanya ingin menampilkan 1 mahasiswa yang dipilih',
            ],
            'meta' => [
                'transcript_number' => 'No. Transkrip',
                'transcript_date' => 'Tgl. Transkrip',
                'diploma_number' => 'No. Ijazah',
                'pisn_number' => 'No. Ijazah Nasional (PISN)',
                'yudisium_period' => 'Periode Yudisium',
                'graduation_date' => 'Tgl. Kelulusan',
                'predicate' => 'Predikat Kelulusan',
            ],
            'empty' => 'Tidak ada data mahasiswa untuk dicetak pada transkrip akademik.',
        ],

        'student_diploma' => [
            'nav_label' => 'Ijazah Mahasiswa',
            'title' => 'Ijazah Mahasiswa',
            'report_title' => 'IJAZAH',
            'fields' => [
                'student' => 'Mahasiswa',
                'unit' => 'Unit Kerja',
                'yudisium_period' => 'Periode Yudisium',
                'entry_year' => 'Angkatan',
            ],
            'placeholders' => [
                'search_student' => 'Cari Mahasiswa',
                'select_period' => '-- Pilih Periode Yudisium --',
                'select_entry_year' => '-- Pilih Angkatan --',
            ],
            'helpers' => [
                'student_optional' => 'Isi Jika hanya ingin menampilkan 1 mahasiswa yang dipilih',
            ],
            'certificate' => [
                'diploma_number' => 'Nomor Ijazah',
                'pisn_number' => 'Nomor Ijazah Nasional (PISN)',
                'certify_line' => 'Dengan ini menyatakan bahwa',
                'name' => 'Nama',
                'nim' => 'Nomor Induk Mahasiswa (NIM)',
                'birth_place_date' => 'Tempat dan Tanggal Lahir',
                'study_program' => 'Program Studi',
                'education_level' => 'Jenjang Pendidikan',
                'graduation_date' => 'Tanggal Kelulusan',
                'sk_number' => 'Nomor SK Yudisium',
                'predicate' => 'Predikat Kelulusan',
                'confer_line' => 'Telah menyelesaikan dengan baik seluruh persyaratan akademik yang ditetapkan, sehingga kepadanya dilimpahkan segala wewenang dan hak yang berhubungan dengan ijazah yang dimilikinya, serta berhak menyandang gelar akademik:',
                'rector_title' => 'Rektor',
                'dean_title' => 'Dekan',
            ],
            'empty' => 'Tidak ada data mahasiswa peserta yudisium untuk dicetak pada ijazah.',
        ],
    ],

    'periods' => [
        'nav_label' => 'Periode Yudisium',
        'label' => 'Periode Yudisium',
        'plural_label' => 'Periode Yudisium',
        'title' => 'Periode Yudisium',
        'settings_title' => 'Pengaturan Periode Yudisium',
        'search_placeholder' => 'Cari Periode Yudisium',
        'empty_table' => 'Belum ada data periode yudisium.',
        'empty_study_programs' => 'Belum ada program studi yang terdaftar pada periode yudisium ini.',
        'participant_lock_notice' => 'Periode yudisium sudah memiliki peserta yudisium atau wisudawan. Hanya kolom Predikat Kelulusan, Tanggal Pendaftaran dan Program studi mahasiswa belum mendaftar yang bisa diubah',
        'locked_program_tooltip' => 'Program studi ini sudah memiliki peserta yudisium pada periode ini dan tidak dapat dihapus.',
        'selected_programs_counter' => ':selected / :total Program Studi terpilih',

        'statuses' => [
            'published' => 'Published',
            'draft' => 'Draft',
        ],

        'filters' => [
            'academic_period' => 'Periode Akademik',
            'unit' => 'Unit',
        ],

        'columns' => [
            'name' => 'Periode Yudisium',
            'registration_dates' => 'Tgl. Pendaftaran',
            'study_programs' => 'Sebaran Program Studi',
            'auto_graduation_predicate' => 'Predikat Kelulusan Otomatis',
            'status' => 'Status Periode',
            'actions' => 'Aksi',
        ],

        'fields' => [
            'academic_period' => 'Periode Akademik',
            'name' => 'Nama Periode Yudisium',
            'status' => 'Status Periode',
            'registration_start_date' => 'Tgl. Awal Pendaftaran',
            'registration_end_date' => 'Tgl. Akhir Pendaftaran',
            'auto_graduation_predicate' => 'Predikat Kelulusan Otomatis',
        ],

        'placeholders' => [
            'select_period' => '-- Pilih Periode Akademik --',
        ],

        'helpers' => [
            'name_example' => 'Contoh: 2023/2024 Ganjil - Gelombang I',
        ],

        'sections' => [
            'select_study_programs' => 'Pilih Program Studi*',
            'select_study_programs_desc' => 'Pengaturan hanya akan diterapkan di program studi terpilih',
            'study_programs_distribution' => 'Sebaran Program Studi',
        ],

        'actions' => [
            'add' => 'Tambah Periode Yudisium',
            'see_all' => 'Lihat Semua',
            'edit_study_programs' => 'Ubah Program Studi',
        ],

        'modals' => [
            'study_programs_heading' => 'Sebaran Program Studi - :name',
            'delete_heading' => 'Hapus Periode Yudisium',
            'delete_description' => 'Apakah Anda yakin ingin menghapus periode yudisium ini?',
        ],

        'validation' => [
            'academic_period_required' => 'Periode Akademik wajib dipilih.',
            'name_required' => 'Nama Periode Yudisium wajib diisi.',
            'start_date_required' => 'Tgl. Awal Pendaftaran wajib diisi.',
            'end_date_required' => 'Tgl. Akhir Pendaftaran wajib diisi.',
            'end_date_after_or_equal' => 'Tgl. Akhir Pendaftaran harus sama dengan atau setelah Tgl. Awal Pendaftaran.',
            'study_programs_required' => 'Pilih minimal 1 program studi untuk periode yudisium ini.',
            'cannot_delete_with_participants' => 'Periode yudisium tidak dapat dihapus karena sudah memiliki peserta yudisium.',
        ],

        'notifications' => [
            'created' => 'Periode yudisium berhasil ditambahkan.',
            'updated' => 'Periode yudisium berhasil diperbarui.',
            'deleted' => 'Periode yudisium berhasil dihapus.',
        ],
    ],
];
