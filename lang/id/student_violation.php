<?php

return [
    'parent_label' => 'Pelanggaran',

    'units' => [
        'points' => 'Poin',
    ],

    'actions' => [
        'add' => 'Tambah',
        'add_new' => 'Tambah Baru',
        'back_to_list' => 'Kembali ke Daftar',
        'edit' => 'Edit',
        'delete' => 'Hapus',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'detail' => 'Detail',
    ],

    'columns' => [
        'actions' => 'Aksi',
    ],

    'types' => [
        'nav_label' => 'Jenis Pelanggaran',
        'heading' => 'Jenis Pelanggaran',
        'label' => 'Jenis Pelanggaran',
        'plural_label' => 'Jenis Pelanggaran',
        'search_placeholder' => 'Cari Jenis Pelanggaran',
        'empty_table' => 'Belum ada data jenis pelanggaran.',
        'columns' => [
            'name' => 'Jenis Pelanggaran',
            'min_point' => 'Batas Bawah',
            'max_point' => 'Batas Atas',
        ],
        'fields' => [
            'name' => 'Jenis Pelanggaran',
            'min_point' => 'Batas Bawah',
            'max_point' => 'Batas Atas',
        ],
        'modals' => [
            'create_heading' => 'Tambah Jenis Pelanggaran',
            'edit_heading' => 'Ubah Jenis Pelanggaran',
            'delete_heading' => 'Hapus Jenis Pelanggaran',
            'delete_description' => 'Apakah Anda yakin ingin menghapus jenis pelanggaran ini?',
        ],
        'notifications' => [
            'created' => 'Jenis pelanggaran berhasil ditambahkan.',
            'updated' => 'Jenis pelanggaran berhasil diperbarui.',
            'deleted' => 'Jenis pelanggaran berhasil dihapus.',
        ],
        'validation' => [
            'in_use' => 'Jenis pelanggaran tidak dapat dihapus karena masih digunakan oleh kelompok, sanksi, atau data pelanggaran mahasiswa.',
        ],
    ],

    'groups' => [
        'nav_label' => 'Kelompok Pelanggaran',
        'heading' => 'Kelompok Pelanggaran',
        'label' => 'Kelompok Pelanggaran',
        'plural_label' => 'Kelompok Pelanggaran',
        'search_placeholder' => 'Cari Kelompok Pelanggaran',
        'empty_table' => 'Belum ada data kelompok pelanggaran.',
        'columns' => [
            'violation_type' => 'Jenis Pelanggaran',
            'education_level' => 'Jenjang',
            'name' => 'Kelompok Pelanggaran',
            'points' => 'Poin',
        ],
        'fields' => [
            'violation_type' => 'Jenis Pelanggaran',
            'violation_type_placeholder' => 'Pilih Jenis Pelanggaran',
            'education_level' => 'Jenjang',
            'education_level_placeholder' => 'Pilih Jenjang',
            'name' => 'Kelompok Pelanggaran',
            'points' => 'Poin',
        ],
        'modals' => [
            'create_heading' => 'Tambah Kelompok Pelanggaran',
            'edit_heading' => 'Ubah Kelompok Pelanggaran',
            'delete_heading' => 'Hapus Kelompok Pelanggaran',
            'delete_description' => 'Apakah Anda yakin ingin menghapus kelompok pelanggaran ini?',
        ],
        'notifications' => [
            'created' => 'Kelompok pelanggaran berhasil ditambahkan.',
            'updated' => 'Kelompok pelanggaran berhasil diperbarui.',
            'deleted' => 'Kelompok pelanggaran berhasil dihapus.',
        ],
        'validation' => [
            'in_use' => 'Kelompok pelanggaran tidak dapat dihapus karena masih digunakan oleh data pelanggaran mahasiswa.',
        ],
    ],

    'sanctions' => [
        'nav_label' => 'Sanksi Pelanggaran',
        'heading' => 'Sanksi Pelanggaran',
        'label' => 'Sanksi Pelanggaran',
        'plural_label' => 'Sanksi Pelanggaran',
        'search_placeholder' => 'Cari Sanksi Pelanggaran',
        'empty_table' => 'Belum ada data sanksi pelanggaran.',
        'columns' => [
            'violation_type' => 'Jenis Pelanggaran',
            'name' => 'Sanksi',
        ],
        'fields' => [
            'violation_type' => 'Jenis Pelanggaran',
            'violation_type_placeholder' => 'Pilih Jenis Pelanggaran',
            'name' => 'Sanksi',
        ],
        'modals' => [
            'create_heading' => 'Tambah Sanksi Pelanggaran',
            'edit_heading' => 'Ubah Sanksi Pelanggaran',
            'delete_heading' => 'Hapus Sanksi Pelanggaran',
            'delete_description' => 'Apakah Anda yakin ingin menghapus sanksi pelanggaran ini?',
        ],
        'notifications' => [
            'created' => 'Sanksi pelanggaran berhasil ditambahkan.',
            'updated' => 'Sanksi pelanggaran berhasil diperbarui.',
            'deleted' => 'Sanksi pelanggaran berhasil dihapus.',
        ],
        'validation' => [
            'in_use' => 'Sanksi pelanggaran tidak dapat dihapus karena masih digunakan oleh data pelanggaran mahasiswa.',
        ],
    ],

    'violations' => [
        'nav_label' => 'Daftar Pelanggaran',
        'heading' => 'Pelanggaran Mahasiswa',
        'detail_subheading' => 'Detail Pelanggaran Mahasiswa',
        'label' => 'Pelanggaran Mahasiswa',
        'plural_label' => 'Pelanggaran Mahasiswa',
        'search_placeholder' => 'Cari Pelanggaran Mahasiswa',
        'empty_table' => 'Belum ada data pelanggaran mahasiswa.',
        'sections' => [
            'main' => 'Data Pelanggaran Mahasiswa',
        ],
        'filters' => [
            'period' => 'Periode',
            'all_periods' => '-- Semua Periode --',
            'type' => 'Jenis',
            'select_type' => '-- Pilih Jenis --',
            'group' => 'Kelompok',
            'select_group' => '-- Pilih Kelompok --',
        ],
        'columns' => [
            'period' => 'Periode',
            'nim' => 'NIM',
            'student_name' => 'Nama Mhs',
            'violation' => 'Pelanggaran',
            'sanction' => 'Sanksi',
            'date' => 'Tanggal',
            'points' => 'Poin',
            'valid' => 'Valid',
        ],
        'fields' => [
            'student' => 'NIM',
            'student_placeholder' => 'Cari NIM atau Nama Mahasiswa',
            'violation_type' => 'Jenis Pelanggaran',
            'violation_type_placeholder' => 'Pilih Jenis Pelanggaran',
            'academic_period' => 'Periode',
            'name' => 'Nama Pelanggaran',
            'location' => 'Lokasi Pelanggaran',
            'violation_date' => 'Tanggal Pelanggaran',
            'violation_group' => 'Kelompok Pelanggaran',
            'violation_group_placeholder' => 'Pilih Kelompok Pelanggaran',
            'points' => 'Poin',
            'sanction' => 'Sanksi',
            'sanction_placeholder' => 'Pilih Sanksi',
            'supporting_file' => 'File Pendukung',
            'supporting_file_helper' => 'jpg, jpeg, pdf (maxsize: 2 MB)',
            'is_valid' => 'Valid',
        ],
        'modals' => [
            'delete' => [
                'heading' => 'Hapus Pelanggaran Mahasiswa',
                'description' => 'Apakah Anda yakin ingin menghapus data pelanggaran mahasiswa ini?',
            ],
            'bulk_delete' => [
                'heading' => 'Hapus Pelanggaran Mahasiswa Terpilih',
                'description' => 'Apakah Anda yakin ingin menghapus seluruh data pelanggaran mahasiswa yang dipilih?',
            ],
        ],
        'notifications' => [
            'created' => 'Pelanggaran mahasiswa berhasil ditambahkan.',
            'updated' => 'Pelanggaran mahasiswa berhasil diperbarui.',
            'deleted' => 'Pelanggaran mahasiswa berhasil dihapus.',
        ],
        'validation' => [
            'group_type_mismatch' => 'Kelompok pelanggaran harus sesuai dengan jenis pelanggaran yang dipilih.',
            'sanction_type_mismatch' => 'Sanksi pelanggaran harus sesuai dengan jenis pelanggaran yang dipilih.',
        ],
    ],

    'validation_page' => [
        'nav_label' => 'Validasi Pelanggaran',
        'heading' => 'Validasi Pelanggaran Mahasiswa',
        'search' => [
            'student_label' => 'Mahasiswa',
            'student_placeholder' => 'Cari NIM atau Nama Mahasiswa',
            'submit' => 'Cari Mahasiswa',
            'empty_prompt' => 'Pilih mahasiswa terlebih dahulu untuk melihat dan memvalidasi data pelanggaran.',
        ],
        'summary' => [
            'heading' => 'Informasi Mahasiswa',
            'name' => 'Nama',
            'faculty' => 'Fakultas',
            'study_program' => 'Program Studi',
            'entry_period' => 'Periode Masuk',
            'semester' => 'Semester',
            'ipk' => 'IPK',
            'total_points' => 'Total Poin',
            'total_valid_points' => 'Total Poin Valid',
        ],
        'violations' => [
            'heading' => 'Data Pelanggaran',
            'empty' => 'Mahasiswa ini belum memiliki data pelanggaran.',
        ],
        'table' => [
            'no' => 'No.',
            'period' => 'Periode',
            'type_group' => 'Jenis & Kelompok',
            'violation' => 'Pelanggaran',
            'sanction' => 'Sanksi',
            'date' => 'Tanggal',
            'points' => 'Poin',
            'file' => 'File',
            'valid' => 'Valid?',
            'download_file' => 'Unduh Berkas',
        ],
        'notifications' => [
            'student_not_found' => 'Data mahasiswa tidak ditemukan.',
            'saved' => 'Validasi :count data pelanggaran mahasiswa berhasil disimpan.',
        ],
    ],
];
