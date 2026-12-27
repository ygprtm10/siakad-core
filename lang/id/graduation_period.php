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
        'empty_table' => 'Daftar Kelompok Wisuda belum dimasukkan',
        'columns' => [
            'name' => 'Nama Kelompok',
            'ceremony_date' => 'Tanggal',
            'venue' => 'Tempat',
            'time' => 'Waktu',
            'quota' => 'Kuota',
            'participants_count' => 'Jumlah Peserta',
            'actions' => 'Aksi',
        ],
    ],
];
