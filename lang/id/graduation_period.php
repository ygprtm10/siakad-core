<?php

return [
    'parent_label' => 'Data Wisuda',
    'nav_label' => 'Periode Wisuda',
    'label' => 'Periode Wisuda',
    'plural_label' => 'Periode Wisuda',

    'title' => 'Wisuda',
    'subheading' => 'Daftar Wisuda',
    'create_title' => 'Tambah Periode Wisuda',
    'detail_title' => 'Detail Wisuda',
    'edit_title' => 'Edit Detail Wisuda',
    'search_placeholder' => 'Cari Wisuda',
    'empty_table' => 'Belum ada data periode wisuda.',

    'subnav' => [
        'detail' => 'Detail Wisuda',
        'yudisium_periods' => 'Periode Yudisium',
        'groups' => 'Kelompok Wisuda',
    ],

    'actions' => [
        'add' => 'Tambah',
        'add_new' => 'Tambah Baru',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'delete' => 'Hapus',
        'bulk_delete' => 'Hapus',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'back_to_list' => 'Kembali ke Daftar',
    ],

    'filters' => [
        'academic_period' => 'Periode Akademik',
        'all_periods' => '-- Semua Periode --',
        'year' => 'Tahun',
    ],

    'fields' => [
        'name' => 'Nama Wisuda',
        'academic_period' => 'Periode Akademik',
    ],

    'summary' => [
        'name' => 'Nama Wisuda',
        'period' => 'Periode',
    ],

    'columns' => [
        'name' => 'Nama Wisuda',
        'academic_period' => 'Periode Akademik',
        'actions' => 'Aksi',
    ],

    'modals' => [
        'delete_heading' => 'Hapus Periode Wisuda',
        'delete_description' => 'Apakah Anda yakin ingin menghapus periode wisuda ini beserta seluruh kelompok wisuda yang terkait?',
        'delete_group_heading' => 'Hapus Kelompok Wisuda',
        'delete_group_description' => 'Apakah Anda yakin ingin menghapus kelompok wisuda ini?',
    ],

    'notifications' => [
        'created' => 'Periode wisuda berhasil ditambahkan.',
        'updated' => 'Periode wisuda berhasil diperbarui.',
        'deleted' => 'Periode wisuda berhasil dihapus.',
        'yudisium_attached' => 'Periode yudisium berhasil ditambahkan ke periode wisuda.',
        'yudisium_detached' => 'Periode yudisium berhasil dilepas dari periode wisuda.',
        'group_created' => 'Kelompok wisuda berhasil ditambahkan.',
        'group_updated' => 'Kelompok wisuda berhasil diperbarui.',
        'group_deleted' => 'Kelompok wisuda berhasil dihapus.',
    ],

    'validation' => [
        'yudisium_period_not_found' => 'Periode yudisium yang dipilih tidak ditemukan.',
    ],

    'yudisium_periods' => [
        'title' => 'Periode Peserta Yudisium',
        'subheading' => 'Daftar Periode Peserta Yudisium',
        'section_heading' => 'Periode Yudisium',
        'empty_year' => 'Belum ada periode yudisium pada tahun yang dipilih.',
    ],

    'groups' => [
        'title' => 'Kelompok Wisuda',
        'subheading' => 'Daftar Kelompok Wisuda',
        'create_title' => 'Tambah Kelompok Wisuda',
        'detail_title' => 'Detail Kelompok Wisuda',
        'edit_title' => 'Edit Kelompok Wisuda',
        'empty_table' => 'Daftar Kelompok Wisuda belum dimasukkan',
        'empty_study_programs' => 'Belum ada program studi yang tersedia.',
        'unlimited_label' => 'Tidak Terbatas (0)',
        'sections' => [
            'group_info' => 'Informasi Kelompok Wisuda',
            'study_programs' => 'Program Studi',
        ],
        'fields' => [
            'name' => 'Nama Kelompok',
            'ceremony_date' => 'Tanggal Wisuda',
            'venue' => 'Tempat Wisuda',
            'start_time' => 'Waktu Mulai',
            'end_time' => 'Waktu Selesai',
            'invitations_per_participant' => 'Jumlah Undangan Tiap Peserta',
            'seat_capacity' => 'Jumlah Tempat Duduk ( 0 tidak terbatas )',
            'persons_per_invitation' => 'Jumlah Orang Per Undangan',
        ],
        'counters' => [
            'selected_programs_badge' => ':selected / :total Prodi dipilih',
            'selected_graduates' => 'Jumlah Mahasiswa Dari Prodi yang Dipilih : :count',
            'total_guests' => 'Jumlah Undangan yang akan Hadir : :count',
        ],
        'columns' => [
            'name' => 'Nama Kelompok',
            'ceremony_date' => 'Tanggal',
            'venue' => 'Tempat',
            'time' => 'Waktu',
            'quota' => 'Kuota',
            'participants_count' => 'Jumlah Peserta',
            'actions' => 'Aksi',
        ],
        'validation' => [
            'name_required' => 'Nama kelompok wajib diisi.',
            'ceremony_date_required' => 'Tanggal wisuda wajib diisi.',
            'venue_required' => 'Tempat wisuda wajib diisi.',
            'end_time_after_start' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            'invitations_min' => 'Jumlah undangan tiap peserta minimal 0.',
            'seat_capacity_min' => 'Jumlah tempat duduk minimal 0.',
            'persons_min' => 'Jumlah orang per undangan minimal 1.',
            'study_programs_required' => 'Pilih minimal 1 program studi untuk kelompok wisuda.',
        ],
    ],
];
