<?php

return [
    'nav_label' => 'Peserta Wisuda',
    'label' => 'Peserta Wisuda',
    'plural_label' => 'Peserta Wisuda',

    'list_title' => 'Peserta Wisuda',
    'list_subheading' => 'Daftar Peserta Wisuda',
    'detail_title' => 'Data Peserta Wisuda',
    'detail_subheading' => 'Detail Peserta Wisuda',
    'search_placeholder' => 'Cari Peserta Wisuda',
    'empty_table' => 'Belum ada data peserta wisuda.',

    'ipk_warning' => 'Jika data IPK tidak tampil, maka silakan periksa periode perwalian terakhir mahasiswa dan periode keluar mahasiswa',
    'validated_lock_notice' => 'Data peserta wisuda ini sudah divalidasi sehingga tidak dapat diubah atau dihapus.',

    'boolean' => [
        'yes' => 'Ya',
        'no' => 'Tidak',
    ],

    'actions' => [
        'add' => 'Tambah',
        'action_group' => 'Aksi',
        'generate_participants' => 'Generate Peserta',
        'validate_participants' => 'Validasi Peserta',
        'set_present' => 'Set Hadir Wisuda',
        'print_list' => 'Cetak Daftar Peserta',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'delete' => 'Hapus',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'close' => 'Tutup',
        'back_to_list' => 'Kembali ke Daftar',
    ],

    'filters' => [
        'graduation_period' => 'Periode Wisuda',
        'all_graduation_periods' => '-- Semua Periode Wisuda --',
        'graduation_group' => 'Kelompok Wisuda',
        'all_groups' => '-- Semua Kelompok --',
        'yudisium_period' => 'Periode Yudisium',
        'all_yudisium_periods' => '-- Semua Periode Yudisium --',
        'study_program' => 'Program Studi',
        'agrees_to_attend' => 'Setuju Ikut Wisuda?',
        'is_present' => 'Hadir Dalam Wisuda?',
        'all' => '-- Semua --',
    ],

    'columns' => [
        'nim' => 'NIM',
        'name' => 'Nama',
        'cohort' => 'Angkatan',
        'study_program' => 'Prodi',
        'yudisium_period' => 'Periode Yudisium',
        'ipk' => 'IPK',
        'agrees_to_attend' => 'Setuju Ikut Wisuda',
        'is_validated' => 'Validasi Mengikuti Wisuda',
        'is_present' => 'Hadir Dalam Wisuda',
        'actions' => 'Aksi',
    ],

    'fields' => [
        'yudisium_student' => 'Mahasiswa Yudisium',
        'yudisium_student_placeholder' => 'Cari NIM atau nama mahasiswa yudisium...',
        'cohort' => 'Angkatan',
        'study_program' => 'Program Studi',
        'yudisium_period' => 'Periode Yudisium',
        'ipk' => 'IPK',
        'graduation_period' => 'Periode Wisuda',
        'graduation_group' => 'Kelompok Wisuda',
        'agrees_to_attend' => 'Setuju Ikut Wisuda',
        'agrees_to_attend_checkbox' => 'Ikut Wisuda',
        'is_validated' => 'Validasi Mengikuti Wisuda',
        'is_validated_checkbox' => 'Valid',
        'is_present' => 'Hadir Dalam Wisuda',
        'is_present_checkbox' => 'Hadir',
        'invitations_count' => 'Jumlah Undangan',
        'extra_invitations_count' => 'Jumlah Undangan Tambahan',
    ],

    'modals' => [
        'generate' => [
            'heading' => 'Peserta Wisuda',
            'graduation_period' => 'Periode Wisuda',
            'col_no' => 'No.',
            'col_study_program' => 'Program Studi',
            'col_count' => 'Jumlah Peserta Wisuda',
            'total_label' => 'Total Peserta',
            'empty_preview' => 'Tidak ada mahasiswa yudisium eligible untuk periode wisuda ini.',
        ],
        'validate' => [
            'heading' => 'Validasi Peserta Wisuda',
            'description' => 'Apakah anda yakin akan melakukan validasi pada peserta yang dipilih? ( Data tidak Bisa diubah setelah di validasi )',
        ],
        'set_present' => [
            'heading' => 'Set Hadir Wisuda',
            'description' => 'Apakah anda yakin akan Mengubah Data Yang Dipilih Menjadi Hadir Dalam Wisuda?',
        ],
        'delete' => [
            'heading' => 'Hapus Peserta Wisuda',
            'description' => 'Apakah Anda yakin ingin menghapus peserta wisuda ini?',
            'bulk_description' => 'Apakah Anda yakin ingin menghapus peserta wisuda yang dipilih? Data yang sudah divalidasi tidak akan dihapus.',
        ],
    ],

    'notifications' => [
        'created' => 'Peserta wisuda berhasil ditambahkan.',
        'updated' => 'Data peserta wisuda berhasil diperbarui.',
        'deleted' => 'Peserta wisuda berhasil dihapus.',
        'bulk_deleted' => ':deleted peserta wisuda berhasil dihapus.',
        'bulk_deleted_with_skipped' => ':deleted peserta wisuda berhasil dihapus (:skipped dilewati karena sudah divalidasi).',
        'none_deleted_validated' => 'Tidak ada data yang dihapus karena seluruh peserta terpilih sudah divalidasi.',
        'generated' => ':created peserta wisuda berhasil digenerate (:skipped sudah terdaftar / dilewati).',
        'validated' => ':count peserta wisuda berhasil divalidasi.',
        'marked_present' => ':count peserta wisuda berhasil diubah menjadi Hadir.',
        'select_at_least_one' => 'Silakan centang minimal satu peserta wisuda terlebih dahulu.',
    ],

    'validation' => [
        'graduation_period_not_found' => 'Periode wisuda yang dipilih tidak ditemukan.',
        'yudisium_student_required' => 'Mahasiswa yudisium wajib dipilih.',
        'yudisium_student_not_participant' => 'Mahasiswa yang dipilih belum terdaftar sebagai peserta yudisium.',
        'duplicate_participant' => 'Mahasiswa tersebut sudah terdaftar pada periode wisuda yang dipilih.',
        'locked_after_validation' => 'Data peserta wisuda yang sudah divalidasi tidak dapat diubah atau dihapus.',
    ],

    'report' => [
        'title' => 'DAFTAR PESERTA WISUDA',
        'empty' => 'Tidak ada data peserta wisuda yang sesuai dengan filter.',
        'columns' => [
            'no' => 'No',
            'nim' => 'NIM',
            'name' => 'Nama Mahasiswa',
            'cohort' => 'Angkatan',
            'study_program' => 'Program Studi',
            'yudisium_period' => 'Periode Yudisium',
            'graduation_group' => 'Kelompok',
            'ipk' => 'IPK',
            'agrees' => 'Setuju',
            'validated' => 'Validasi',
            'present' => 'Hadir',
            'invitations' => 'Undangan',
        ],
        'summary' => [
            'total_participants' => 'Total Peserta',
            'total_validated' => 'Total Tervalidasi',
            'total_present' => 'Total Hadir',
            'total_invitations' => 'Total Undangan',
        ],
    ],
];
