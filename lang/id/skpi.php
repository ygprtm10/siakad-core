<?php

return [
    'parent_label' => 'SKPI',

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

    'program_settings' => [
        'nav_label' => 'Setting Informasi Prodi',
        'heading' => 'Setting Informasi Prodi',
        'list_subheading' => 'Daftar Setting Informasi Prodi',
        'detail_subheading' => 'Detail Setting Informasi Prodi',
        'label' => 'Setting Informasi Prodi',
        'plural_label' => 'Setting Informasi Prodi',
        'search_placeholder' => 'Cari Setting Informasi Prodi',
        'empty_table' => 'Data kosong',
        'format_callout' => [
            'heading' => 'Keterangan Format Nomor SKPI',
            'nomor' => 'Tempat Kosong Untuk Nomor SKPI',
            'bulan_romawi' => 'Bulan Nomor SKPI Format Romawi',
            'bulan_biasa' => 'Bulan Nomor SKPI Format Biasa',
            'tahun' => 'Tahun Nomor SKPI',
        ],
        'sections' => [
            'metadata' => 'Informasi Program Studi & SKPI',
        ],
        'tabs' => [
            'kkni' => 'Setting KKNI',
            'working_capability' => 'Kemampuan Kerja',
            'knowledge_competency' => 'Penguasaan Pengetahuan',
            'special_attitude' => 'Sikap Khusus',
        ],
        'columns' => [
            'education_level' => 'Jenjang Pendidikan',
            'study_program_name' => 'Nama Program Studi',
        ],
        'fields' => [
            'study_program' => 'Program Studi',
            'study_program_placeholder' => 'Pilih Program Studi',
            'education_level' => 'Jenjang Pendidikan',
            'further_education_level' => 'Jenjang Pendidikan Lanjutan',
            'further_education_level_placeholder' => 'Pilih Jenjang Pendidikan Lanjutan',
            'admission_requirements' => 'Syarat Penerimaan',
            'admission_requirements_en' => 'Syarat Penerimaan (EN)',
            'study_duration' => 'Lama Studi',
            'education_type' => 'Jenis Pendidikan',
            'education_type_en' => 'Jenis Pendidikan (EN)',
            'further_education_type' => 'Jenis Pendidikan Lanjutan',
            'further_education_type_en' => 'Jenis Pendidikan Lanjutan (EN)',
            'kkni_level' => 'Level KKNI (Jika Ada)',
            'professional_status' => 'Status Profesi (Jika Ada)',
            'instruction_language' => 'Bahasa Pengantar',
            'instruction_language_en' => 'Bahasa Pengantar (EN)',
            'skpi_number_format' => 'Format Nomor SKPI',
            'kkni_introduction' => 'Pendahuluan',
            'kkni_introduction_en' => 'Pendahuluan (EN)',
            'kkni_info' => 'Info KKNI',
            'kkni_info_en' => 'Info KKNI (EN)',
            'working_capability' => 'Kemampuan Kerja',
            'working_capability_en' => 'Kemampuan Kerja (EN)',
            'knowledge_competency' => 'Penguasaan Pengetahuan',
            'knowledge_competency_en' => 'Penguasaan Pengetahuan (EN)',
            'special_attitude' => 'Sikap Khusus',
            'special_attitude_en' => 'Sikap Khusus (EN)',
        ],
        'modals' => [
            'delete' => [
                'heading' => 'Hapus Setting Informasi Prodi',
                'description' => 'Apakah Anda yakin ingin menghapus konfigurasi informasi prodi SKPI ini?',
            ],
        ],
        'notifications' => [
            'created' => 'Setting informasi prodi SKPI berhasil ditambahkan.',
            'updated' => 'Setting informasi prodi SKPI berhasil diperbarui.',
            'deleted' => 'Setting informasi prodi SKPI berhasil dihapus.',
        ],
    ],

    'report_page' => [
        'nav_label' => 'SKPI Mahasiswa',
        'heading' => 'SKPI Mahasiswa',
        'subheading' => 'Laporan SKPI Mahasiswa',
        'search' => [
            'student_label' => 'Mahasiswa',
            'student_placeholder' => 'Cari NIM atau Nama Mahasiswa',
            'submit' => 'Cari',
            'reset' => 'Reset',
            'empty_prompt' => 'Pilih mahasiswa terlebih dahulu untuk memeriksa kesiapan akademik dan mencetak dokumen SKPI.',
        ],
        'actions' => [
            'print_skpi' => 'Cetak SKPI',
        ],
        'readiness' => [
            'heading' => 'Status Kesiapan Akademik Mahasiswa',
            'ipk' => 'IPK',
            'failed_courses' => 'MK Tidak Lulus',
            'billing' => 'Tagihan',
            'passed_credits' => 'SKS Lulus',
            'remaining_mandatory' => 'Sisa MK Wajib',
            'thesis_passed' => 'Lulus Skripsi',
            'courses_unit' => ':count MK',
            'credits_unit' => ':count SKS',
            'paid' => 'Lunas',
            'unpaid' => 'Belum Lunas',
            'yes' => 'Ya',
            'not_yet' => 'Belum',
        ],
        'notifications' => [
            'student_not_found' => 'Data mahasiswa tidak ditemukan.',
        ],
    ],

    'print' => [
        'toolbar_title' => 'Laporan SKPI Mahasiswa',
        'button_print' => 'Cetak',
        'header_id' => 'Surat Keterangan Pendamping Ijazah',
        'header_en' => 'DIPLOMA SUPPLEMENT',
        'number_prefix' => 'No. :',
    ],
];
