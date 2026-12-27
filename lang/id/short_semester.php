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
        'save' => 'Simpan',
        'cancel' => 'Batal',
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
];
