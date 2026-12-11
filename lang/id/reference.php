<?php

return [
    'semester_types' => [
        'odd' => 'Ganjil',
        'even' => 'Genap',
        'short' => 'Pendek',
    ],

    'region_levels' => [
        'province' => 'Provinsi',
        'regency' => 'Kabupaten / Kota',
        'district' => 'Kecamatan',
    ],

    'degree_levels' => [
        'D3' => 'Diploma 3 (D3)',
        'D4' => 'Sarjana Terapan (D4)',
        'S1' => 'Sarjana (S1)',
        'S2' => 'Magister (S2)',
        'S3' => 'Doktor (S3)',
        'Profesi' => 'Profesi',
    ],

    'common' => [
        'code' => 'Kode',
        'feeder_code' => 'Kode Neo Feeder',
        'feeder_id' => 'UUID Neo Feeder',
        'feeder_synced_at' => 'Terakhir Sinkron Feeder',
        'name' => 'Nama',
        'is_active' => 'Aktif',
        'created_at' => 'Dibuat Pada',
        'updated_at' => 'Diperbarui Pada',
    ],

    'faculties' => [
        'label' => 'Fakultas',
        'plural_label' => 'Daftar Fakultas',
        'navigation_label' => 'Fakultas',
        'fields' => [
            'code' => 'Kode Fakultas',
            'name' => 'Nama Fakultas',
            'short_name' => 'Singkatan',
            'study_programs_count' => 'Jumlah Prodi',
            'is_active' => 'Aktif',
        ],
    ],

    'study_programs' => [
        'label' => 'Program Studi',
        'plural_label' => 'Daftar Program Studi',
        'navigation_label' => 'Program Studi',
        'sections' => [
            'general' => 'Profil Akademik Program Studi',
            'storefront' => 'Konten Pemasaran Portal PMB Publik',
        ],
        'fields' => [
            'faculty' => 'Fakultas',
            'code' => 'Kode Prodi',
            'name' => 'Nama Program Studi',
            'slug' => 'Slug URL Portal PMB',
            'slug_helper' => 'Kosongkan untuk membuat slug otomatis dari nama program studi.',
            'degree_level' => 'Jenjang',
            'degree_title' => 'Gelar Lulusan (contoh: S.Kom.)',
            'study_duration' => 'Masa Studi (contoh: 4 Tahun)',
            'total_credits' => 'Total SKS',
            'accreditation' => 'Akreditasi',
            'learning_system' => 'Sistem Pembelajaran',
            'short_career_summary' => 'Ringkasan Prospek Karier',
            'description' => 'Deskripsi Program Studi (Tentang)',
            'curriculum_overview' => 'Ringkasan Materi Kurikulum',
            'career_prospects' => 'Detail Prospek Karier',
            'admission_requirements' => 'Syarat & Jadwal Pendaftaran',
            'tuition_overview' => 'Informasi Biaya Kuliah',
            'hero_image_path' => 'URL / Path Gambar Banner',
            'is_featured' => 'Tampilkan Unggulan di Portal PMB',
            'feeder_id' => 'UUID Prodi Neo Feeder',
            'is_active' => 'Aktif',
        ],
    ],

    'academic_periods' => [
        'label' => 'Periode Akademik',
        'plural_label' => 'Periode Akademik',
        'navigation_label' => 'Periode Akademik',
        'sections' => [
            'general' => 'Informasi Periode',
            'schedule' => 'Jadwal Perkuliahan & Penilaian',
        ],
        'fields' => [
            'code' => 'Kode Periode (contoh: 20261)',
            'name' => 'Nama Periode',
            'academic_year' => 'Tahun Akademik',
            'semester_type' => 'Jenis Semester',
            'start_date' => 'Tanggal Mulai',
            'end_date' => 'Tanggal Selesai',
            'study_plan_start_at' => 'Mulai KRS',
            'study_plan_end_at' => 'Batas Akhir KRS',
            'grading_end_at' => 'Batas Akhir Input Nilai',
            'is_active' => 'Periode Aktif',
            'feeder_id' => 'ID Semester Neo Feeder',
        ],
        'actions' => [
            'activate' => 'Aktifkan Periode',
            'activate_confirm' => 'Mengaktifkan periode ini akan menonaktifkan periode akademik aktif lainnya. Lanjutkan?',
        ],
        'notifications' => [
            'activated' => 'Periode akademik :name telah diaktifkan.',
        ],
    ],

    'religions' => [
        'label' => 'Agama',
        'plural_label' => 'Referensi Agama',
        'navigation_label' => 'Agama',
    ],

    'registration_types' => [
        'label' => 'Jenis Pendaftaran',
        'plural_label' => 'Referensi Jenis Pendaftaran',
        'navigation_label' => 'Jenis Pendaftaran',
    ],

    'regions' => [
        'label' => 'Wilayah (Neo Feeder)',
        'plural_label' => 'Referensi Wilayah',
        'navigation_label' => 'Wilayah',
        'fields' => [
            'feeder_region_id' => 'ID Wilayah (Neo Feeder)',
            'parent' => 'Induk Wilayah',
            'name' => 'Nama Wilayah',
            'level' => 'Tingkat',
        ],
    ],
];
